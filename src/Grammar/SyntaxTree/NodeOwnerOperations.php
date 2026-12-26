<?php

/**
 * @file NodeOwnerOperations.php
 * 
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @author Instituto Universitario Mixto Tecnológico de Informática
 * @author Universitat Politècnica de València
 * 
 * 
 * @brief
 *     NodeOwner EClass user operations implementation
 */

namespace Ssaezba\GrammarGen\Grammar\SyntaxTree;

use Ssaezba\AppSupport\Support\Facades\Log;

trait NodeOwnerOperations
{

    /* Operations */

    /**
     * Operation createOwner
     * @param string $ownerId
     * @return NodeOwner
     */
    static function createOwner(string $ownerId): NodeOwner
    {
        $nodeOwner = NodeOwner::create();
        $nodeOwner->setOwnerId($ownerId);

        return $nodeOwner;
    }


}

