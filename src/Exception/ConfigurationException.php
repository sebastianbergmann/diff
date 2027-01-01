<?php declare(strict_types=1);
/*
 * This file is part of sebastian/diff.
 *
 * (c) Sebastian Bergmann <sebastian@phpunit.de>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */
namespace SebastianBergmann\Diff;

use function gettype;
use function is_object;
use function sprintf;
use InvalidArgumentException;

final class ConfigurationException extends InvalidArgumentException implements Exception
{
    public function __construct(string $option, string $expected, mixed $value, int $code = 0, ?\Exception $previous = null)
    {
        if (is_object($value)) {
            $actual = $value::class;
        } elseif (null === $value) {
            $actual = '<null>';
        } else {
            /** @phpstan-ignore binaryOp.invalid */
            $actual = gettype($value) . '#' . $value;
        }

        parent::__construct(
            sprintf(
                'Option "%s" must be %s, got "%s".',
                $option,
                $expected,
                $actual,
            ),
            $code,
            $previous,
        );
    }
}
