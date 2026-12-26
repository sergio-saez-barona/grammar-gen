<?php
/**
 * This file is part of ssaezba/grammar-gen.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2022-2026 Sergio Sáez
 * @license MIT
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

