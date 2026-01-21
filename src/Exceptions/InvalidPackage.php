<?php

namespace Naviisml\Package\Exceptions;

class InvalidPackage extends \Exception
{
    public function __construct()
    {
        parent::__construct('This package does not have a name. You can set one with `$package->name("yourName")`');
    }
}
