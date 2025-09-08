<?php

namespace Mattia\MqttBundle;

use Mattia\MqttBundle\DependencyInjection\MattiaMqttExtension;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

class MattiaMqttBundle extends AbstractBundle
{
    public function getContainerExtension(): MattiaMqttExtension|null
    {
        return new MattiaMqttExtension();
    }
}
