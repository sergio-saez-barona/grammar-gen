<?php

return [
    "authors" => [
        "Sergio Sáez <ssaez@iti.es>",
        "Cyber-Physical Systems Group",
        "Instituto Tecnológico de Informática",
    ],
    "options" => [
        // Invokes the beginRule/endRule method before/after each rule
        "rule-process" => true,
        // Use a factory for the model classes
        "model-factory" => false,
        // Maximum k for a valid LL(k) grammar
        "max-k" => 2,
    ],
];