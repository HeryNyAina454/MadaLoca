<?php
// Format v1 d'une location : les champs tels que la base les fournit (format figé, ne plus le modifier).
class CommandePresenterV1
{
    public static function presenter(array $c): array
    {
        return $c;
    }
}
