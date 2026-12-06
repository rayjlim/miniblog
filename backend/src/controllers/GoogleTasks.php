<?php

namespace App\controllers;
use Google\Client as Google_Client;
use Google\Service\Calendar as Google_Service_Calendar;
use Google\Service\Tasks as Google_Service_Tasks;
defined('ABSPATH') or exit('No direct script access allowed');

use App\core\Logger;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

/**
 *   Handle App config settings
 */
class GoogleTasks
{
    private const SCOPE = Google_Service_Tasks::TASKS_READONLY;
    private const CALENDAR_SCOPE = Google_Service_Calendar::CALENDAR_READONLY;
    private const TOKEN_FILE = 'google_token.json';

    /**
     * Absolute path to the OAuth client credentials JSON.
     */
    private function authConfigPath(): string
    {
        return dirname(__DIR__, 2) . '/config/' . $_ENV['AUTH_CONFIG_FILE'];
    }

    /**
     * Absolute path to the stored OAuth token (access + refresh).
     */
    private function tokenPath(): string
    {
        return dirname(__DIR__, 2) . '/config/' . self::TOKEN_FILE;
    }

    private function redirectUri(): string
    {
        if (!empty($_ENV['GOOGLE_REDIRECT_URI'])) {
            return $_ENV['GOOGLE_REDIRECT_URI'];
        }

        // Fall back to an absolute URL derived from the app's own domain so the
        // OAuth handshake still works when GOOGLE_REDIRECT_URI is not configured.
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? $_ENV['DOMAIN'] ?? 'localhost';
        $basePath = rtrim($_ENV['BASE_PATH'] ?? '', '/');

        return $scheme . '://' . $host . $basePath . '/tasks/callback';
    }

    /**
     * A Google client with credentials and scope loaded but no user token yet.
     */
    private function baseClient(): Google_Client
    {
        $client = new Google_Client();
        $client->setAuthConfig($this->authConfigPath());
        $client->addScope(self::SCOPE);
        $client->addScope(self::CALENDAR_SCOPE);
        $client->setAccessType('offline'); // request a refresh token
        return $client;
    }

    private function loadToken(): ?array
    {
        $path = $this->tokenPath();
        if (!is_readable($path)) {
            return null;
        }
        $token = json_decode((string) file_get_contents($path), true);
        return is_array($token) ? $token : null;
    }

    private function saveToken(array $token): void
    {
        file_put_contents($this->tokenPath(), json_encode($token, JSON_PRETTY_PRINT));
    }

    /**
     * Build a client that is actually authorized, refreshing the access token
     * from the stored refresh token when it has expired.
     *
     * @throws \RuntimeException when no token is stored or refresh fails
     */
    private function authenticatedClient(): Google_Client
    {
        $client = $this->baseClient();

        $token = $this->loadToken();
        if (!$token) {
            throw new \RuntimeException(
                'Google Tasks is not authorized yet. Open /tasks/connect once to grant access.'
            );
        }
        $client->setAccessToken($token);

        if ($client->isAccessTokenExpired()) {
            $refreshToken = $client->getRefreshToken();
            if (!$refreshToken) {
                throw new \RuntimeException(
                    'Stored Google token expired and has no refresh token. Re-run /tasks/connect.'
                );
            }

            $newToken = $client->fetchAccessTokenWithRefreshToken($refreshToken);
            if (isset($newToken['error'])) {
                $reason = $newToken['error_description'] ?? $newToken['error'];
                throw new \RuntimeException('Failed to refresh Google token: ' . $reason);
            }

            // The library keeps the refresh token in the returned credentials.
            $this->saveToken($client->getAccessToken());
        }

        return $client;
    }

    /**
     * Step 1 of the one-time OAuth grant: redirect the browser to Google's consent screen.
     */
    function connect()
    {
        $client = $this->baseClient();
        $client->setRedirectUri($this->redirectUri());
        // Force the consent screen so a refresh token is always returned.
        $client->setPrompt('consent');

        header('Location: ' . filter_var($client->createAuthUrl(), FILTER_SANITIZE_URL));
        exit;
    }

    /**
     * Step 2 of the one-time OAuth grant: Google redirects back here with a code,
     * which we exchange for an access + refresh token and persist.
     */
    function callback(Request $request, Response $response)
    {
        $code = $request->getQueryParams()['code'] ?? null;
        if (!$code) {
            $response->getBody()->write(json_encode([
                'status' => 'fail',
                'message' => 'Missing authorization code.',
            ]));
            return $response->withStatus(400)->withHeader('Content-Type', 'application/json');
        }

        $client = $this->baseClient();
        $client->setRedirectUri($this->redirectUri());
        $token = $client->fetchAccessTokenWithAuthCode($code);

        if (isset($token['error'])) {
            $reason = $token['error_description'] ?? $token['error'];
            Logger::log('Google Tasks token exchange failed: ' . $reason, array('logFilePrefix' => 'mb-google'));
            $response->getBody()->write(json_encode([
                'status' => 'fail',
                'message' => 'Token exchange failed: ' . $reason,
            ]));
            return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
        }

        $this->saveToken($token);

        $response->getBody()->write(json_encode([
            'status' => 'ok',
            'message' => 'Google Tasks authorized.',
        ]));
        return $response->withHeader('Content-Type', 'application/json');
    }

    /**
     * Fetch completed tasks for a specific day from Google Tasks API.
     *
     * @param Google_Client $client Authenticated Google Client instance
     * @param string $taskListId The ID of the task list (use '@default' for default list)
     * @param string $targetDateStr Date string in 'YYYY-MM-DD' format (e.g., '2026-11-08')
     * @return array List of completed tasks
     */
    function getCompletedTasksForDay($client, $taskListId, $targetDateStr)
    {
        // Initialize the Google Tasks service
        $service = new Google_Service_Tasks($client);

        // The Tasks API `dueMin`/`dueMax` filter is unreliable (it returns nothing
        // for valid due dates), so fetch the tasks and match the due date here.
        $optParams = [
            'showCompleted' => true,
            'showHidden'    => true, // Crucial: catches tasks hidden/cleared by the UI
        ];

        try {
            $completedTasks = [];
            $pageToken = null;
            $totalItems = 0;

            do {
                if ($pageToken) {
                    $optParams['pageToken'] = $pageToken;
                }

                // Fetch the tasks
                $results = $service->tasks->listTasks($taskListId, $optParams);
                $totalItems += count($results->getItems() ?: []);

                if ($results->getItems()) {
                    foreach ($results->getItems() as $task) {
                        // Google stores `due` as midnight UTC of the chosen day,
                        // so the date portion is a direct match for targetDate.
                        $due = $task->getDue();
                        if (!$due || substr($due, 0, 10) !== $targetDateStr) {
                            continue;
                        }

                        // Only tasks that actually have a completion timestamp.
                        if (!$task->getCompleted()) {
                            continue;
                        }

                        // Dump every attribute Google returned for this task.
                        $completedTasks[] = (array) $task->toSimpleObject();
                    }
                }

                // Handle pagination if there are many tasks in a single day
                $pageToken = $results->getNextPageToken();
            } while ($pageToken);

            // Order the matched tasks by completion time (earliest first).
            usort(
                $completedTasks,
                function ($a, $b) {
                    return strcmp($a['completed'], $b['completed']);
                }
            );

            $completedTasks[] = $totalItems;

            return $completedTasks;
        } catch (\Throwable $e) {
            Logger::log('Google Tasks fetch failed: ' . $e->getMessage(), array('logFilePrefix' => 'mb-google'));
            echo 'Error fetching tasks: ' . $e->getMessage();
            return [];
        }
    }

    /**
     * Fetch events from a Google Calendar for a specific day.
     *
     * @param Google_Client $client Authenticated Google Client instance
     * @param string $calendarId The calendar ID (use 'primary' for the main calendar)
     * @param string $targetDateStr Date string in 'YYYY-MM-DD' format (e.g., '2026-11-08')
     * @return array List of events ordered by start time
     */
    function getCalendarEventsForDay($client, $calendarId, $targetDateStr)
    {
        $service = new Google_Service_Calendar($client);

        $timezone = date_default_timezone_get();
        try {
            $dayStart = new \DateTimeImmutable($targetDateStr . ' 00:00:00', new \DateTimeZone($timezone));
        } catch (\Throwable $e) {
            Logger::log('Google Calendar invalid date: ' . $targetDateStr, array('logFilePrefix' => 'mb-google'));
            return [];
        }
        $dayEnd = $dayStart->modify('+1 day');

        // `singleEvents` expands recurring events into individual instances and
        // is required by `orderBy=startTime`; timeMin/timeMax bound the query to the day.
        $optParams = [
            'singleEvents' => true,
            'orderBy'      => 'startTime',
            'timeMin'      => $dayStart->format(\DateTimeInterface::RFC3339),
            'timeMax'      => $dayEnd->format(\DateTimeInterface::RFC3339),
        ];

        try {
            $events = [];
            $pageToken = null;

            do {
                if ($pageToken) {
                    $optParams['pageToken'] = $pageToken;
                }

                $results = $service->events->listEvents($calendarId, $optParams);

                foreach ($results->getItems() ?: [] as $event) {
                    // All-day events carry `date`; timed events carry `dateTime`.
                    $start = $event->getStart();
                    $end = $event->getEnd();

                    // A Google Task with a time is mirrored into Calendar as an
                    // event whose description links back to tasks.google.com.
                    // Its `eventType` is unreliable, so detect it via that link
                    // and skip it so tasks don't leak into the events results.
                    $description = $event->getDescription();
                    if ($description !== null && str_contains($description, 'tasks.google.com/task/')) {
                        continue;
                    }

                    $events[] = [
                        'id'       => $event->getId(),
                        'summary'  => $event->getSummary(),
                        'location' => $event->getLocation(),
                        'start'    => $start ? ($start->getDateTime() ?: $start->getDate()) : null,
                        'end'      => $end ? ($end->getDateTime() ?: $end->getDate()) : null,
                        'allDay'   => $start ? ($start->getDate() !== null) : false,
                    ];
                }

                // Handle pagination if there are many events in a single day.
                $pageToken = $results->getNextPageToken();
            } while ($pageToken);

            return $events;
        } catch (\Throwable $e) {
            Logger::log('Google Calendar fetch failed: ' . $e->getMessage(), array('logFilePrefix' => 'mb-google'));
            echo 'Error fetching calendar events: ' . $e->getMessage();
            return [];
        }
    }

    // --- Example Usage ---
    function showCompletedTasks(Request $request, Response $response)
    {
        try {
            $client = $this->authenticatedClient();
        } catch (\Throwable $e) {
            Logger::log('Google Tasks auth failed: ' . $e->getMessage(), array('logFilePrefix' => 'mb-google'));
            $response->getBody()->write($e->getMessage());
            return $response->withStatus(500);
        }

        $taskListId = '@default';
        $dateToQuery = $request->getQueryParams()['date'] ?? date('Y-m-d');

        $tasks = $this->getCompletedTasksForDay($client, $taskListId, $dateToQuery);

        $totalItems = array_pop($tasks);

        $items = [];
        foreach ($tasks as $task) {
            $items[] = [
                'title' => $task['title'],
                'due'   => $task['due'],
            ];
        }

        $output = json_encode([
            'tasks'      => $items,
            'totalItems' => $totalItems,
            'date'       => $dateToQuery,
        ]);

        $response->getBody()->write($output);
        return $response;
    }

    /**
     * HTTP handler for fetching a day's Google Calendar events.
     *
     * Query params: `date` (YYYY-MM-DD, default today), `calendarId` (default 'primary').
     */
    function showCalendarEvents(Request $request, Response $response)
    {
        try {
            $client = $this->authenticatedClient();
        } catch (\Throwable $e) {
            Logger::log('Google Calendar auth failed: ' . $e->getMessage(), array('logFilePrefix' => 'mb-google'));
            $response->getBody()->write($e->getMessage());
            return $response->withStatus(500);
        }

        $params = $request->getQueryParams();
        $calendarId = $params['calendarId'] ?? 'primary';
        $dateToQuery = $params['date'] ?? date('Y-m-d');

        $events = $this->getCalendarEventsForDay($client, $calendarId, $dateToQuery);

        $output = json_encode([
            'events'     => $events,
            'totalItems' => count($events),
            'date'       => $dateToQuery,
            'calendarId' => $calendarId,
        ]);

        $response->getBody()->write($output);
        return $response->withHeader('Content-Type', 'application/json');
    }
}
