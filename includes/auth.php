<?php
session_start();

function isLoggedIn()
{
    return isset($_SESSION['user_id']);
}

function isAdmin()
{
    return (isset($_SESSION['user_role']) && $_SESSION['user_role'] == 0);
}

function isModerator()
{
    return (isset($_SESSION['user_role']) && $_SESSION['user_role'] == 1);
}

function isUser()
{
    return (isset($_SESSION['user_role']) && $_SESSION['user_role'] == 2);
}
