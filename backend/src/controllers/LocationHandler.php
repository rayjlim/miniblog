<?php

namespace App\controllers;

defined('ABSPATH') or exit('No direct script access allowed');

use Psr\Container\ContainerInterface;
use App\core\DevHelp;
use App\core\Logger;
use App\models\SmsLocation;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use \stdClass;
use \Exception;

/**
 *   This class will handle the Create, Read, Update, Delete Functionality
 *   for the Locations
 */
class LocationHandler
{
    public $dao = null;

    private $container;

    public function __construct(ContainerInterface $container)
    {
        $this->container = $container;
    }

    /**
     * List all Locations
     *
     * @param Request $request
     * @param Response $response
     *
     * @return Response
     */
    public function listLocations(Request $request, Response $response): Response
    {
        $factory = $this->container->get('Objfactory');
        $this->dao = $factory->makeSmsLocationsDAO();
        DevHelp::debugMsg('start list locations ' . __FILE__);

        $locations = $this->dao->list();

        $reply = new stdClass();
        $reply->locations = $locations;
        $reply->totalItems = count($locations);

        $response->getBody()->write(json_encode($reply));
        return $response->withHeader('Content-Type', 'application/json');
    }

    /**
     * Get a single Location by id
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     * @return Response
     */
    public function getLocation(Request $request, Response $response, $args): Response
    {
        $factory = $this->container->get('Objfactory');
        $this->dao = $factory->makeSmsLocationsDAO();
        DevHelp::debugMsg('start get location ' . __FILE__);

        $location = $this->dao->load((int)$args['id']);

        $response->getBody()->write(json_encode($location));
        return $response->withHeader('Content-Type', 'application/json');
    }

    /**
     * Create a new Location
     *
     * @param Request $request
     * @param Response $response
     *
     * @return Response
     */
    public function addLocation(Request $request, Response $response): Response
    {
        $factory = $this->container->get('Objfactory');
        $this->dao = $factory->makeSmsLocationsDAO();
        DevHelp::debugMsg('start add location ' . __FILE__);

        $location = json_decode($request->getBody());
        if (!$location) {
            throw new Exception('Invalid json' . $request->getBody());
        }

        $newLocation = new SmsLocation();
        $newLocation->title = $location->title;
        $newLocation->lat = (float)$location->lat;
        $newLocation->lon = (float)$location->lon;
        $newLocation->tag = isset($location->tag) ? $location->tag : null;
        $newLocation->id = $this->dao->insert($newLocation);
        Logger::log("Add Location: \t" . $newLocation->id . "\t" . $newLocation->title);

        $response->getBody()->write(json_encode($newLocation));
        return $response
            ->withHeader('Content-Type', 'application/json')
            ->withStatus(201);
    }

    /**
     * Update an existing Location
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     * @return Response
     */
    public function updateLocation(Request $request, Response $response, $args): Response
    {
        $factory = $this->container->get('Objfactory');
        $this->dao = $factory->makeSmsLocationsDAO();
        DevHelp::debugMsg('start update location ' . __FILE__);

        $location = json_decode($request->getBody());
        if (!$location) {
            throw new Exception('Invalid json' . $request->getBody());
        }

        $updated = new SmsLocation();
        $updated->id = (int)$args['id'];
        $updated->title = $location->title;
        $updated->lat = (float)$location->lat;
        $updated->lon = (float)$location->lon;
        $updated->tag = isset($location->tag) ? $location->tag : null;
        $this->dao->update($updated);

        $response->getBody()->write(json_encode($updated));
        return $response
            ->withHeader('Content-Type', 'application/json')
            ->withStatus(201);
    }

    /**
     * Delete a Location
     *
     * @param Request $request
     * @param Response $response
     * @param array $args
     *
     * @return Response
     */
    public function deleteLocation(Request $request, Response $response, $args): Response
    {
        $factory = $this->container->get('Objfactory');
        $this->dao = $factory->makeSmsLocationsDAO();
        DevHelp::debugMsg('start delete location ' . __FILE__);

        $rowsAffected = $this->dao->delete((int)$args['id']);
        Logger::log("Delete Location: \t" . $args['id']);

        $metaData = new stdClass();
        $metaData->rowsAffected = $rowsAffected;
        $response->getBody()->write(json_encode($metaData));
        return $response
            ->withHeader('Content-Type', 'application/json')
            ->withStatus(201);
    }
}
