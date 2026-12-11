<?php
// Levée quand l'utilisateur est connecté mais que son rôle ne permet pas l'action
class AccessDenied extends RuntimeException
{
}
