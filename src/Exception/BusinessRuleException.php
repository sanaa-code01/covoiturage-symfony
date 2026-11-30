<?php

namespace App\Exception;

/**
 * Levée quand une règle métier est violée (surréservation, annulation hors délai…).
 * Le message est destiné à l'utilisateur final.
 */
class BusinessRuleException extends \DomainException
{
}
