<?php
namespace Saklig;

use finfo;

/** Leser bare ekte HTTP-opplastinger; klientens MIME-type og filsti stoles ikke på */
final class Vedlegg
{
    public static function read(mixed $file, array &$errors): ?array 
    {
        if ($file === null) {
            return null;
        }

        if (!is_array($file) || !is_int($file['error'] ?? null)) {
            $errors[] = 'Ugyldig vedlegg.';
            return null;
        }

        // Avslutt tidlig når vedlegg mangler eller opplastingen har feilet
        switch ($file['error']) {
            case UPLOAD_ERR_NO_FILE:
                return null;

            case UPLOAD_ERR_OK:
                break;

            default:
                $errors[] = 'Vedlegget kunne ikke lastes opp. Maksimal størrelse er 2 MB (og begrenses også av PHP-oppsettet).';
                return null;
        }

        if (!is_string($file['tmp_name'] ?? null) || !is_uploaded_file($file['tmp_name'])) {
            $errors[] = 'Ugyldig opplasting.';
            return null;
        }

        $size = filesize($file['tmp_name']);
        if (!$size || $size > 2 * 1024 * 1024) {
            $errors[] = 'Vedlegget må være mellom 1 byte og 2 MB.';
            return null;
        }

        $allowedTypes = [
            'application/pdf' => ['pdf'],
            'image/jpeg' => ['jpg', 'jpeg'],
            'image/png' => ['png'],
        ];
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        $originalName = is_string($file['name'] ?? null) ? $file['name'] : '';
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

        if (!isset($allowedTypes[$mime]) || !in_array($extension, $allowedTypes[$mime], true)) {
            $errors[] = 'Vedlegget må være en PDF-, JPG- eller PNG-fil med samsvarende filinnhold.';
            return null;
        }

        // Vent med å lese filinnholdet til hele skjemaet er gyldig
        if ($errors) {
            return null;
        }

        $data = file_get_contents($file['tmp_name']);
        if ($data === false) {
            $errors[] = 'Kunne ikke lese vedlegget. Prøv igjen.';
            return null;
        }

        // Binærdata lagres i serverens sesjon, uten offentlig filsti
        return [
            'name' => 'vedlegg.' . $extension,
            'mime' => $mime,
            'data' => $data,
        ];
    }

}
