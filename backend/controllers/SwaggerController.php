<?php


declare(strict_types=1);

namespace app\controllers;

use light\swagger\SwaggerAction;
use light\swagger\SwaggerApiAction;
use Yii;
use yii\web\Controller;

final class SwaggerController extends Controller
{
    public function actions(): array
    {
        return [
            'index' => [
                'class' => SwaggerAction::class,
                'restUrl' => '/openapi.yaml',
            ],
            'json-schema' => [
                'class' => SwaggerApiAction::class,
                'scanDir' => [
                    Yii::getAlias('@app/controllers'),
                    Yii::getAlias('@app/forms'),
                ],
            ],
        ];
    }
}