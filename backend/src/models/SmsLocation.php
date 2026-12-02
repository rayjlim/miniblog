<?php

/**
 * Model for Location
 *
 * PHP version 8
 *
 * @category PHP
 * @package  Miniblog
 */

namespace App\models;

defined('ABSPATH') or exit('No direct script access allowed');

class SmsLocation
{
    /**
     * The location id
     *
     * @var integer
     */
    public int $id;
    /**
     * The location title
     *
     * @var string
     */
    public string $title;
    /**
     * The location latitude
     *
     * @var float
     */
    public float $lat;
    /**
     * The location longitude
     *
     * @var float
     */
    public float $lon;
    /**
     * The location tag, blank or null allowed
     *
     * @var string|null
     */
    public ?string $tag = null;
}
