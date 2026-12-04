<?php
namespace backend\controllers;
use yii\web\Controller;
use yii\filters\VerbFilter;
use yii\web\ForbiddenHttpException;
class BaseController extends Controller
{
    public function behaviors() {
        return ['verbs'=>['class'=>VerbFilter::class,'actions'=>[]]];
    }
    public function beforeAction($action) {
        if (!parent::beforeAction($action)) return false;
        if (\Yii::$app->user->isGuest) {
            \Yii::$app->user->setReturnUrl(\Yii::$app->request->url);
            return $this->redirect(['site/login']) && false;
        }
        return true;
    }
    protected function onlyPost() {
        if (!\Yii::$app->request->isPost) throw new \yii\web\MethodNotAllowedHttpException('Gunakan POST.');
    }
    protected function ok($text,$route=null) {
        \Yii::$app->session->setFlash('success',$text);
        return $this->redirect($route ?: \Yii::$app->request->referrer ?: ['site/index']);
    }
    protected function handle(\Throwable $e,$route=null) {
        \Yii::error($e->getMessage(), __METHOD__);
        \Yii::$app->session->setFlash('danger',$e instanceof \yii\base\UserException ? $e->getMessage() : 'Operasi tidak berhasil. Periksa log server.');
        return $this->redirect($route ?: \Yii::$app->request->referrer ?: ['site/index']);
    }
}
