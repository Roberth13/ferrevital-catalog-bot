<?php

declare(strict_types=1);

namespace App\Services;

use DivisionByZeroError;
use InvalidArgumentException;
use Symfony\Component\ExpressionLanguage\ExpressionLanguage;
use Symfony\Component\ExpressionLanguage\SyntaxError;
use Throwable;

class FormulaPricingService
{
    private ExpressionLanguage $expressionLanguage;

    public function __construct(?ExpressionLanguage $expressionLanguage = null)
    {
        $this->expressionLanguage = $expressionLanguage ?? new ExpressionLanguage();
    }

    /**
     * Normaliza una fórmula copiada de Excel o WhatsApp a una expresión matemática estándar.
     */
    public function normalize(string $formula): string
    {
        $normalized = preg_replace('/\s+/', '', $formula) ?? '';
        $normalized = ltrim($normalized, '=');
        $normalized = mb_strtolower($normalized, 'UTF-8');
        $normalized = str_replace(',', '.', $normalized);

        return preg_replace('/(?<=costo|[0-9)])x(?=[0-9.(]|costo)/', '*', $normalized) ?? $normalized;
    }

    /**
     * Normaliza, valida contra lista blanca y ejecuta una prueba con costo = 100.
     *
     * @throws InvalidArgumentException
     */
    public function validate(string $formula): string
    {
        $normalized = $this->normalize($formula);

        if ($normalized === '') {
            throw new InvalidArgumentException('La fórmula de cálculo no puede estar vacía.');
        }

        if (! preg_match('/^(?:[0-9+\-*\/().]|costo)+$/', $normalized)) {
            throw new InvalidArgumentException(
                'La fórmula contiene caracteres o palabras no permitidas. Solo se admite la variable "costo", números, paréntesis () y operadores (+, -, *, /, x).'
            );
        }

        try {
            $testResult = $this->evaluate($normalized, 100.0);
        } catch (DivisionByZeroError) {
            throw new InvalidArgumentException('La fórmula provoca una división por cero.');
        } catch (SyntaxError) {
            throw new InvalidArgumentException('La fórmula tiene un error de sintaxis o paréntesis desbalanceados.');
        } catch (Throwable $e) {
            throw new InvalidArgumentException('La fórmula no es válida: ' . $e->getMessage());
        }

        if (! is_finite($testResult)) {
            throw new InvalidArgumentException('La fórmula produce un resultado numérico inválido.');
        }

        return $normalized;
    }

    /**
     * Calcula el precio de venta para un costo dado usando una fórmula previamente normalizada.
     *
     * @throws InvalidArgumentException
     */
    public function calculate(string $normalizedFormula, float $costo, bool $roundUp = false): float
    {
        try {
            $result = $this->evaluate($normalizedFormula, $costo);
        } catch (DivisionByZeroError) {
            throw new InvalidArgumentException('La fórmula provocó una división por cero durante el cálculo.');
        } catch (Throwable $e) {
            throw new InvalidArgumentException('Error al evaluar la fórmula: ' . $e->getMessage());
        }

        if (! is_finite($result)) {
            throw new InvalidArgumentException('El resultado del cálculo no es un número válido.');
        }

        return $roundUp ? (float) ceil($result) : round($result, 2);
    }

    private function evaluate(string $normalizedFormula, float $costo): float
    {
        $result = $this->expressionLanguage->evaluate($normalizedFormula, ['costo' => $costo]);

        if (! is_int($result) && ! is_float($result)) {
            throw new InvalidArgumentException('La fórmula debe devolver un valor numérico.');
        }

        return (float) $result;
    }
}
