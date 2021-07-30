<?php

return [
    "authors" => [
        "Sergio Sáez <ssaez@iti.es>",
        "Cyber-Physical Systems Group",
        "Instituto Tecnológico de Informática",
    ],
    "options" => [
        // Use a factory for the model classes
        "model-factory" => false,
        // Maximum k for a valid LL(k) grammar
        "max-k" => 2,
        // Includes code for extending the scanner behaviour
        "scanner-code" => true,
        // Includes code for extending the parser behaviour
        "parser-code" => true,
    ],
];