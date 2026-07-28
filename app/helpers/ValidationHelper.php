<?php

declare(strict_types=1);

namespace App\Helpers;

/**
 * VitaHome MVP 1.0 — Helper de Validación
 *
 * Validaciones reutilizables para formularios y datos de entrada.
 * Sin dependencias de framework. Cada método retorna true/false.
 *
 * Modo de uso — validación individual:
 *   if (!ValidationHelper::email($input)) { ... }
 *
 * Modo de uso — validación por lotes:
 *   $errors = ValidationHelper::validate($data, [
 *       'email'    => 'required|email|maxLength:255',
 *       'nombre'   => 'required|minLength:2|maxLength:100',
 *       'telefono' => 'telefono',
 *   ]);
 *
 *   if (!empty($errors)) {
 *       // $errors = ['email' => ['El campo email es obligatorio.'], ...]
 *   }
 *
 * @package App\Helpers
 * @version 1.0.0
 * @author  Backend PHP VitaHome
 */
class ValidationHelper
{
    // ================================================================
    // Validación por Lotes
    // ================================================================

    /**
     * Valida un array de datos contra un conjunto de reglas.
     *
     * Formato de reglas: 'campo' => 'regla1|regla2:param|regla3'
     *
     * Reglas disponibles:
     *   required, email, minLength:N, maxLength:N,
     *   numeric, integer, date, in:val1,val2,val3,
     *   telefono, documento, passwordStrength,
     *   match:campo_confirmacion
     *
     * @param array<string,mixed>  $data   Datos a validar
     * @param array<string,string> $rules  Reglas por campo
     * @param array<string,string> $labels Nombres legibles de campos (opcional)
     *
     * @return array<string,array<int,string>> Errores agrupados por campo (vacío si todo es válido)
     */
    public static function validate(array $data, array $rules, array $labels = []): array
    {
        $errors = [];

        foreach ($rules as $field => $ruleString) {
            $fieldRules = explode('|', $ruleString);
            $value      = $data[$field] ?? null;
            $label      = $labels[$field] ?? $field;

            foreach ($fieldRules as $rule) {
                $param = null;

                // Separar regla de parámetro (ej: 'minLength:3')
                if (strpos($rule, ':') !== false) {
                    [$rule, $param] = explode(':', $rule, 2);
                }

                $error = self::applyRule($rule, $value, $param, $label, $data);

                if ($error !== null) {
                    $errors[$field][] = $error;
                }
            }
        }

        return $errors;
    }

    /**
     * Verifica si la validación pasó (sin errores).
     *
     * @param array<string,array<int,string>> $errors Resultado de validate()
     *
     * @return bool true si no hay errores
     */
    public static function passed(array $errors): bool
    {
        return empty($errors);
    }

    /**
     * Retorna todos los mensajes de error como lista plana.
     *
     * @param array<string,array<int,string>> $errors Resultado de validate()
     *
     * @return array<int,string> Lista de mensajes
     */
    public static function flatten(array $errors): array
    {
        $flat = [];

        foreach ($errors as $fieldErrors) {
            foreach ($fieldErrors as $message) {
                $flat[] = $message;
            }
        }

        return $flat;
    }

    // ================================================================
    // Validaciones Individuales
    // ================================================================

    /**
     * Verifica si un valor no está vacío.
     *
     * @param mixed $value Valor a verificar
     *
     * @return bool
     */
    public static function required(mixed $value): bool
    {
        if ($value === null) {
            return false;
        }

        if (is_string($value)) {
            return trim($value) !== '';
        }

        return true;
    }

    /**
     * Valida formato de email.
     *
     * @param string $email Email a validar
     *
     * @return bool
     */
    public static function email(string $email): bool
    {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    /**
     * Verifica longitud mínima de una cadena.
     *
     * @param string $value Cadena a verificar
     * @param int    $min   Longitud mínima
     *
     * @return bool
     */
    public static function minLength(string $value, int $min): bool
    {
        return mb_strlen($value, 'UTF-8') >= $min;
    }

    /**
     * Verifica longitud máxima de una cadena.
     *
     * @param string $value Cadena a verificar
     * @param int    $max   Longitud máxima
     *
     * @return bool
     */
    public static function maxLength(string $value, int $max): bool
    {
        return mb_strlen($value, 'UTF-8') <= $max;
    }

    /**
     * Verifica si un valor es numérico.
     *
     * @param mixed $value Valor a verificar
     *
     * @return bool
     */
    public static function numeric(mixed $value): bool
    {
        return is_numeric($value);
    }

    /**
     * Verifica si un valor es un entero (o string con formato entero).
     *
     * @param mixed $value Valor a verificar
     *
     * @return bool
     */
    public static function integer(mixed $value): bool
    {
        return filter_var($value, FILTER_VALIDATE_INT) !== false;
    }

    /**
     * Valida formato de fecha (Y-m-d).
     *
     * @param string $date Fecha a validar
     *
     * @return bool
     */
    public static function date(string $date): bool
    {
        $parsed = \DateTime::createFromFormat('Y-m-d', $date);

        return $parsed !== false && $parsed->format('Y-m-d') === $date;
    }

    /**
     * Verifica si un valor está dentro de una lista permitida.
     *
     * @param mixed        $value   Valor a verificar
     * @param array<mixed> $allowed Lista de valores permitidos
     *
     * @return bool
     */
    public static function in(mixed $value, array $allowed): bool
    {
        return in_array($value, $allowed, true);
    }

    // ================================================================
    // Validaciones VitaHome Específicas
    // ================================================================

    /**
     * Valida formato de teléfono colombiano.
     *
     * Acepta: 3001234567, +573001234567, 300 123 4567
     * Mínimo 7 dígitos, máximo 15.
     *
     * @param string $telefono Teléfono a validar
     *
     * @return bool
     */
    public static function telefono(string $telefono): bool
    {
        // Eliminar espacios y guiones
        $clean = preg_replace('/[\s\-\(\)]/', '', $telefono);

        if ($clean === null || $clean === '') {
            return false;
        }

        // Formato: opcional +, luego solo dígitos, 7-15 caracteres
        return (bool) preg_match('/^\+?\d{7,15}$/', $clean);
    }

    /**
     * Valida número de documento colombiano.
     *
     * Entre 4 y 20 caracteres, solo alfanuméricos y guiones.
     *
     * @param string $documento Número de documento
     *
     * @return bool
     */
    public static function documento(string $documento): bool
    {
        $documento = trim($documento);

        if ($documento === '') {
            return false;
        }

        return (bool) preg_match('/^[a-zA-Z0-9\-]{4,20}$/', $documento);
    }

    /**
     * Valida tipo de documento contra los ENUM permitidos.
     *
     * Permitidos: CC, CE, TI, PP, RC, NIT, PA
     *
     * @param string $tipo Tipo de documento
     *
     * @return bool
     */
    public static function documentoTipo(string $tipo): bool
    {
        return self::in($tipo, ['CC', 'CE', 'TI', 'PP', 'RC', 'NIT', 'PA']);
    }

    /**
     * Valida fortaleza de contraseña.
     *
     * Requisitos MVP:
     *   - Mínimo 8 caracteres
     *   - Al menos 1 mayúscula
     *   - Al menos 1 minúscula
     *   - Al menos 1 dígito
     *
     * @param string $password Contraseña a validar
     *
     * @return bool
     */
    public static function passwordStrength(string $password): bool
    {
        if (mb_strlen($password, 'UTF-8') < 8) {
            return false;
        }

        if (mb_strlen($password, 'UTF-8') > 72) {
            return false;
        }

        // Al menos 1 mayúscula
        if (!preg_match('/[A-Z]/', $password)) {
            return false;
        }

        // Al menos 1 minúscula
        if (!preg_match('/[a-z]/', $password)) {
            return false;
        }

        // Al menos 1 dígito
        if (!preg_match('/\d/', $password)) {
            return false;
        }

        return true;
    }

    /**
     * Valida tipo de sangre.
     *
     * Permitidos: A+, A-, B+, B-, AB+, AB-, O+, O-
     *
     * @param string $tipo Tipo de sangre
     *
     * @return bool
     */
    public static function tipoSangre(string $tipo): bool
    {
        return self::in($tipo, ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-']);
    }

    /**
     * Valida género.
     *
     * Permitidos: M, F, O
     *
     * @param string $genero Género
     *
     * @return bool
     */
    public static function genero(string $genero): bool
    {
        return self::in($genero, ['M', 'F', 'O']);
    }

    // ================================================================
    // Motor de Reglas
    // ================================================================

    /**
     * Aplica una regla individual y retorna el mensaje de error o null.
     *
     * @param string              $rule  Nombre de la regla
     * @param mixed               $value Valor a validar
     * @param string|null         $param Parámetro de la regla
     * @param string              $label Nombre legible del campo
     * @param array<string,mixed> $data  Todos los datos (para match)
     *
     * @return string|null Mensaje de error o null si pasó
     */
    private static function applyRule(
        string $rule,
        mixed $value,
        ?string $param,
        string $label,
        array $data
    ): ?string {
        // Si el campo no es required y está vacío, saltar otras reglas
        if ($rule !== 'required' && ($value === null || $value === '')) {
            return null;
        }

        $stringValue = (string) ($value ?? '');

        switch ($rule) {
            case 'required':
                if (!self::required($value)) {
                    return "El campo {$label} es obligatorio.";
                }
                break;

            case 'email':
                if (!self::email($stringValue)) {
                    return "El campo {$label} debe ser un email válido.";
                }
                break;

            case 'minLength':
                $min = (int) ($param ?? 0);
                if (!self::minLength($stringValue, $min)) {
                    return "El campo {$label} debe tener al menos {$min} caracteres.";
                }
                break;

            case 'maxLength':
                $max = (int) ($param ?? 255);
                if (!self::maxLength($stringValue, $max)) {
                    return "El campo {$label} no puede exceder {$max} caracteres.";
                }
                break;

            case 'numeric':
                if (!self::numeric($value)) {
                    return "El campo {$label} debe ser numérico.";
                }
                break;

            case 'integer':
                if (!self::integer($value)) {
                    return "El campo {$label} debe ser un número entero.";
                }
                break;

            case 'date':
                if (!self::date($stringValue)) {
                    return "El campo {$label} debe ser una fecha válida (AAAA-MM-DD).";
                }
                break;

            case 'in':
                $allowed = explode(',', $param ?? '');
                if (!self::in($stringValue, $allowed)) {
                    return "El valor del campo {$label} no es válido.";
                }
                break;

            case 'telefono':
                if (!self::telefono($stringValue)) {
                    return "El campo {$label} debe ser un teléfono válido.";
                }
                break;

            case 'documento':
                if (!self::documento($stringValue)) {
                    return "El campo {$label} debe ser un número de documento válido.";
                }
                break;

            case 'documentoTipo':
                if (!self::documentoTipo($stringValue)) {
                    return "El tipo de documento no es válido.";
                }
                break;

            case 'passwordStrength':
                if (!self::passwordStrength($stringValue)) {
                    return "La contraseña debe tener mínimo 8 caracteres y máximo 72 caracteres, 1 mayúscula, 1 minúscula y 1 número.";
                }
                break;

            case 'tipoSangre':
                if (!self::tipoSangre($stringValue)) {
                    return "El tipo de sangre no es válido.";
                }
                break;

            case 'genero':
                if (!self::genero($stringValue)) {
                    return "El género seleccionado no es válido.";
                }
                break;

            case 'match':
                $otherField = $param ?? '';
                $otherValue = $data[$otherField] ?? null;
                if ($value !== $otherValue) {
                    return "El campo {$label} no coincide.";
                }
                break;

            default:
                return "Regla de validación desconocida: {$rule}";
        }

        return null;
    }
}
