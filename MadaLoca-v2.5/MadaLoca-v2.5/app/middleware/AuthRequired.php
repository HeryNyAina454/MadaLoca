<?php
// Levée quand une page protégée est demandée sans être connecté
class AuthRequired extends RuntimeException
{
}
