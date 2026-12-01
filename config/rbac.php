<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Roles and permissions
    |--------------------------------------------------------------------------
    |
    | Source of truth for the RBAC tables. RolesAndPermissionsSeeder syncs this
    | file into the database. Super Admin bypasses every permission check.
    | Judge and Display have no permissions: judges join by PIN and the display
    | screen is a public page.
    |
    */

    'roles' => [
        'super_admin' => ['Super Admin', 'Full system control'],
        'tournament_admin' => ['Tournament Admin', 'Tournaments, categories, schedules and matches'],
        'registration_officer' => ['Registration Officer', 'Reviews athlete registrations and documents'],
        'weight_officer' => ['Weight Officer', 'Official weigh-in and category approval'],
        'chef' => ['Chef / Ring Controller', 'Controls matches on assigned rings'],
        'judge' => ['Judge', 'Submits scores only'],
        'coach' => ['Coach', 'Manages own athletes, views schedule and results'],
        'athlete' => ['Athlete', 'Views own information, schedule and results'],
        'display' => ['Display Screen', 'Public live display'],
    ],

    'permissions' => [
        'users.manage' => ['Manage users', 'users'],
        'roles.manage' => ['Manage roles and permissions', 'users'],
        'audit.view' => ['View audit logs', 'system'],
        'reports.view' => ['View reports', 'reports'],
        'tournaments.manage' => ['Manage tournaments', 'tournament'],
        'categories.manage' => ['Manage categories', 'tournament'],
        'schedules.manage' => ['Generate schedules', 'tournament'],
        'matches.manage' => ['Manage matches', 'tournament'],
        'rings.manage' => ['Manage rings', 'tournament'],
        'clubs.manage' => ['Manage clubs and coaches', 'registration'],
        'athletes.manage' => ['Manage athletes', 'registration'],
        'registrations.review' => ['Approve or reject registrations', 'registration'],
        'documents.verify' => ['Verify documents', 'registration'],
        'draws.manage' => ['Generate draws', 'tournament'],
        'weights.record' => ['Record official weight', 'weigh-in'],
        'matches.control' => ['Control matches', 'match-day'],
        'judges.approve' => ['Generate PIN and approve judges', 'match-day'],
        'athletes.manage_own' => ['Manage own athletes', 'portal'],
        'schedule.view' => ['View schedule', 'portal'],
        'results.view' => ['View results', 'portal'],
        'profile.view' => ['View personal information', 'portal'],
    ],

    // super_admin is implicit (Gate::before) and therefore has no list.
    'role_permissions' => [
        'tournament_admin' => [
            'tournaments.manage', 'categories.manage', 'draws.manage', 'schedules.manage', 'matches.manage', 'rings.manage',
            'clubs.manage', 'athletes.manage', 'registrations.review', 'reports.view', 'schedule.view', 'results.view',
        ],
        'registration_officer' => ['clubs.manage', 'athletes.manage', 'registrations.review', 'documents.verify'],
        'weight_officer' => ['weights.record'],
        'chef' => ['matches.control', 'judges.approve', 'schedule.view'],
        'judge' => [],
        'coach' => ['athletes.manage_own', 'schedule.view', 'results.view'],
        'athlete' => ['profile.view', 'schedule.view', 'results.view'],
        'display' => [],
    ],

];
