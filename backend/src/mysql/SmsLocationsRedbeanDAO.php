<?php

namespace App\mysql;

defined('ABSPATH') or exit('No direct script access allowed');

use \RedBeanPHP\R as R;
use App\dao\SmsLocationsDao;
use App\models\SmsLocation;

// R::debug(TRUE);


class SmsLocationsRedbeanDAO implements SmsLocationsDao
{
    /**
     * Get Location object by primary key
     *
     * @param int $id primary key
     *
     * @return array
     */
    public function load(int $id): array
    {
        $post = R::load(LOCATIONS, $id);
        return $post->export();
    }

    /**
     * Delete record from table
     *
     * @param int $id Id of smsLocation
     *
     * @return int
     */
    public function delete(int $id): int
    {
        $postBean = R::load(LOCATIONS, $id);
        R::trash($postBean);
        return 1;
    }

    /**
     * Insert record to table
     *
     * @param SmsLocation $smsLocation Data for insertion
     *
     * @return int Id of new location
     */
    public function insert(SmsLocation $smsLocation): int
    {
        $postBean = R::xdispense(LOCATIONS);
        $postBean->title = $smsLocation->title;
        $postBean->lat = $smsLocation->lat;
        $postBean->lon = $smsLocation->lon;
        $postBean->tag = $smsLocation->tag;
        $id = (int)R::store($postBean);
        return $id;
    }

    /**
     * Update record in table
     *
     * @param SmsLocation $smsLocation Data for update
     *
     * @return void
     */
    public function update(SmsLocation $smsLocation): void
    {
        $postBean = R::load(LOCATIONS, $smsLocation->id);
        $postBean->title = $smsLocation->title;
        $postBean->lat = $smsLocation->lat;
        $postBean->lon = $smsLocation->lon;
        $postBean->tag = $smsLocation->tag;
        R::store($postBean);
    }

    /**
     * List all Locations ordered by title
     *
     * @return array
     */
    public function list(): array
    {
        $posts = R::findAll(LOCATIONS, '1 = 1 ORDER BY title ASC');
        $sequencedArray = array_values(array_map(function ($item) {
            return $item->export();
        }, $posts));

        return $sequencedArray;
    }
}
