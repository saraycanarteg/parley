<?php

namespace Tests\Support;

use RuntimeException;

/** Falla que una prueba provoca a propósito, para comprobar que la transacción se revierte. */
class FalloSimulado extends RuntimeException {}
