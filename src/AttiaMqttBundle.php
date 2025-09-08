<?php

namespace Attia\MqttBundle;

use Attia\MqttBundle\DependencyInjection\AttiaMqttExtension;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

class AttiaMqttBundle extends AbstractBundle
{
    public function getContainerExtension(): AttiaMqttExtension|null
    {
        return new AttiaMqttExtension();
    }
}
