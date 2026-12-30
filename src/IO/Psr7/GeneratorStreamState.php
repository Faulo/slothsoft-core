<?php
declare(strict_types = 1);

namespace Slothsoft\Core\IO\Psr7;

/** @internal */
enum GeneratorStreamState {
    case Uninitialized;
    case FirstChunk;
    case Reading;
    case Exhausted;
    case Aborted;
}
