<?php

namespace App\Http\Controllers;

use OpenApi\Attributes as OA;

#[
    OA\Info(
        title: 'Simple Blog API',
        version: '1.0.0',
        description: 'This is the API documentation for Simple Blog API.',
    ),
    OA\Server(url: '/api/v1', description: 'Local V1'),
    OA\Contact(
        name: 'Abel Ardhana Simanungkalit',
        url: 'https://github.com/abela-a',
        email: 'work.abelardhana@gmail.com',
    ),
]
abstract class Controller
{
    //
}
