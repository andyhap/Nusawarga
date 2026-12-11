<?php

/*
| Dataset peran Pest untuk pengujian matriks RBAC di seluruh modul.
| Dipakai bersama helper `asRole($role)` di tests/Pest.php.
*/

dataset('roles.all', [
    'warga' => ['warga'],
    'sekretaris' => ['sekretaris'],
    'bendahara' => ['bendahara'],
    'ketua' => ['ketua'],
]);

dataset('roles.pengurus', [
    'sekretaris' => ['sekretaris'],
    'bendahara' => ['bendahara'],
    'ketua' => ['ketua'],
]);

dataset('roles.non_ketua', [
    'warga' => ['warga'],
    'sekretaris' => ['sekretaris'],
    'bendahara' => ['bendahara'],
]);

dataset('roles.non_sekretaris', [
    'warga' => ['warga'],
    'bendahara' => ['bendahara'],
    'ketua' => ['ketua'],
]);

dataset('roles.non_bendahara', [
    'warga' => ['warga'],
    'sekretaris' => ['sekretaris'],
    'ketua' => ['ketua'],
]);

dataset('roles.non_sekretaris_ketua', [
    'warga' => ['warga'],
    'bendahara' => ['bendahara'],
]);

dataset('roles.non_bendahara_ketua', [
    'warga' => ['warga'],
    'sekretaris' => ['sekretaris'],
]);
