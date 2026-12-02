<?php
namespace App\dao;

defined('ABSPATH') or exit('No direct script access allowed');

use App\models\SmsLocation;

interface SmsLocationsDao
{
    /**
     * Get Domain object by primary key
     *
     * @param int $id primary key
     *
     * @return SmsLocation[]
     */
    public function load(int $id): array;

    /**
     * Delete record from table
     *
     * @param int $id Id of smsLocation
     */
    public function delete(int $id): int;

    /**
     * Insert record to table
     *
     * @param SmsLocation $smsLocation Data for insertion
     * @return int Id of new location
     */
    public function insert(SmsLocation $smsLocation): int;

    /**
     * Update record in table
     *
     * @param SmsLocation $smsLocation Data for update
     */
    public function update(SmsLocation $smsLocation): void;

    /**
     * List Locations
     */
    public function list(): array;
}
