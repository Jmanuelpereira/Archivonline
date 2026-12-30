<?php
declare(strict_types=1);

// Los números son los mismos que usaba el proyecto original.

const CARRERAS = [
    1 => 'Ingeniería de Sistemas',
    2 => 'Ingeniería Eléctrica',
    3 => 'Administración',
    4 => 'Derecho',
    5 => 'Psicología',
    6 => 'Comunicación Social',
    7 => 'Contaduría Pública',
];

const UNIVERSIDADES = [
    1 => 'Universidad Bicentenaria de Aragua',
    2 => 'Universidad Central de Venezuela',
    3 => 'Universidad Simón Bolívar',
    4 => 'Universidad de Carabobo',
    5 => 'Universidad de Los Andes',
    6 => 'Universidad Arturo Michelena',
];

const SEMESTRES = [
    1 => '1er semestre', 2 => '2do semestre', 3 => '3er semestre', 4 => '4to semestre',
    5 => '5to semestre', 6 => '6to semestre', 7 => '7mo semestre', 8 => '8vo semestre',
    9 => '9no semestre', 10 => '10mo semestre',
];

// Solo son sugerencias: al subir un documento se puede escribir otra materia.
const MATERIAS = [
    'Cultura I', 'Cultura II', 'Deontología', 'DHP I', 'DHP II', 'Estructura',
    'Lógica Matemática', 'Matemática I', 'Matemática II', 'Matemática III',
    'Matemática IV', 'Matemática V', 'TGS',
];

const RAZONES = [
    1 => 'Contenido inapropiado',
    2 => 'Contenido falso',
    3 => 'Vulgar u ofensivo',
    4 => 'Fuera de lugar',
    5 => 'Otra razón',
];

const RANGOS = ['estudiante' => 'Estudiante', 'profesor' => 'Profesor', 'admin' => 'Administrador'];
