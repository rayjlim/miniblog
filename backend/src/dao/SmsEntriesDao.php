<?php
namespace App\dao;

defined('ABSPATH') or exit('No direct script access allowed');

use App\models\SmsEntrie;
use App\models\ListParams;

interface SmsEntriesDao
{
    /**
     * Get Domain object by primary key
     *
     * @param int $id primary key
     *
     * @return array
     */
    public function load(int $id): array;

    /**
     * Delete record from table
     *
     * @param int $id Id of SmsEntrie
     *
     * @return int
     */
    public function delete(int $id): int;

    /**
     * Insert record to table
     *
     * @param SmsEntrie $smsEntrie SmsEntrie data for insertion
     *
     * @return int Id of new entry
     */
    public function insert(SmsEntrie $smsEntrie): int;

    /**
     * Update record in table
     *
     * @param SmsEntrie $smsEntrie SmsEntrie data for update
     *
     * @return void
     */
    public function update(SmsEntrie $smsEntrie): void;

    /**
     * List Journal Entries
     *
     * @param ListParams $listParams ListParams for search options
     *
     * @return array
     */
    public function list(ListParams $listParams): array;

    /**
     * Get entries that are from the same day of the year
     *
     * @param object $date Target date
     *
     * @return array
     */
    public function getSameDayEntries(object $date): array;

    /**
     * Get Year and Months list of all entries
     *
     * @return array
     */
    public function getYearMonths(): array;
}
