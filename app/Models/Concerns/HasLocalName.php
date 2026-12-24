<?php

namespace App\Models\Concerns;

/** Shows the Bangla name when the visitor reads the shop in Bangla and one is set. */
trait HasLocalName
{
    public function localName(): string
    {
        return app()->getLocale() === 'bn' && filled($this->name_bn) ? $this->name_bn : $this->name;
    }
}
