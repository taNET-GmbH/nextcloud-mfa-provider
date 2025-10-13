<?php

declare(strict_types=1);

return [
    "routes" => [
        ["name" => "admin#index", "url" => "/admin", "verb" => "GET"],
        ["name" => "admin#save", "url" => "/admin/save", "verb" => "POST"],
    ],
];
