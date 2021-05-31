<?php

return [
    "authors" => [
        "Sergio Sáez <ssaez@iti.es>",
        "Cyber-Physical Systems Group",
        "Instituto Tecnológico de Informática",
    ],
    "options" => [
        // Invokes the preProcess and postProcess method just after the creation of a given object and before its return
        "object-process" => true,
        // Invokes the beginRule/endRule method before/after each rule
        "rule-process" => true,
        // Use a factory for the model classes
        "model-factory" => false,
    ],
];