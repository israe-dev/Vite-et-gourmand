<?php

namespace App\Exceptions;

use RuntimeException;

// Refus prévu (stock, adresse, statut). Son message est écrit pour le client et peut être affiché.
class CommandeImpossible extends RuntimeException {}
