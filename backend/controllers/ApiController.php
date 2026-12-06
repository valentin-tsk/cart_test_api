<?php

declare(strict_types=1);

namespace app\controllers;

use app\forms\CartCalculateForm;
use app\models\Product;
use app\models\Promocode;
use app\models\Setting;
use app\services\CartCalculator;
use DomainException;
use Throwable;
use Yii;
use yii\web\Controller;
use yii\web\Response;

final class ApiController extends Controller
{
    public function __construct(
        $id,
        $module,
        private readonly CartCalculator $calculator,
        $config = []
    ) {
        parent::__construct($id, $module, $config);
    }

    public function beforeAction($action): bool
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        return parent::beforeAction($action);
    }

    public function actionCatalog(): array
    {
        $products = Product::find()
            ->where(['is_gift_only' => false])
            ->asArray()
            ->all();

        $promocodes = Promocode::find()->select('code')->column();

        return [
            'products' => $products,
            'promocodes' => $promocodes,
            'settings' => Setting::getAllMap(),
        ];
    }

    public function actionCalculate(): array
    {
        $form = new CartCalculateForm();
        $form->load(Yii::$app->request->getBodyParams(), '');

        if (!$form->validate()) {
            Yii::$app->response->statusCode = 422;
            $firstErrors = $form->getFirstErrors();
            return [
                'error' => reset($firstErrors) ?: 'Ошибка валидации запроса.',
                'details' => $form->getErrors(),
            ];
        }

        try {
            return $this->calculator->calculate($form);
        } catch (DomainException $e) {
            Yii::$app->response->statusCode = 422;
            return ['error' => $e->getMessage()];
        } catch (Throwable $e) {
            Yii::$app->response->statusCode = 500;
            return ['error' => 'Внутренняя ошибка сервера: ' . $e->getMessage()];
        }
    }
}