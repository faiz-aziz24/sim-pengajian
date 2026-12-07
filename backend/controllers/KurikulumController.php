<?php

namespace backend\controllers;

use common\models\CapaianMengajiBuku;
use common\services\{CapaianMengajiService, TerritoryDirectory};
use Yii;
use yii\base\UserException;
use yii\db\IntegrityException;
use yii\web\{BadRequestHttpException, HttpException, NotFoundHttpException};

class KurikulumController extends BaseController
{
    public function beforeAction($action)
    {
        if (!parent::beforeAction($action)) {
            return false;
        }
        Yii::$app->response->headers->set('Cache-Control', 'private, no-store');
        return true;
    }

    public function actionIndex($jenis = CapaianMengajiService::ALQURAN, $item = null, $filter = 'semua', $halaman = 1)
    {
        $categories = CapaianMengajiService::categories();
        if (!is_string($jenis) || !isset($categories[$jenis])) {
            throw new NotFoundHttpException('Bagian capaian mengaji tidak ditemukan.');
        }
        $owner = Yii::$app->user->id;
        $isQuran = $jenis === CapaianMengajiService::ALQURAN;
        $items = $isQuran ? CapaianMengajiService::suratList($owner) : CapaianMengajiService::bukuList($owner, $jenis);
        $id = $item ?? ($items[0]['id'] ?? null);
        $selected = $id === null ? null : CapaianMengajiService::item($owner, $jenis, $this->id($id));
        $viewParams = ['jenis' => $jenis, 'item' => $id, 'filter' => $this->filter($filter)];
        $progress = $selected === null ? null : CapaianMengajiService::progress(
            $owner, $jenis, $selected, $viewParams['filter'], $this->page($halaman)
        );
        $canManage = !$isQuran && CapaianMengajiService::canManageCatalog();
        $newBook = $canManage ? new CapaianMengajiBuku(['jenis' => $jenis]) : null;
        $editBook = $canManage && $selected !== null ? CapaianMengajiService::buku($owner, $jenis, $id) : null;
        if ($editBook?->jamaah_id !== null) {
            $editBook = null;
        }
        return $this->render('index', compact('categories', 'items', 'selected', 'viewParams', 'progress', 'newBook', 'editBook', 'isQuran'));
    }

    public function actionTandai()
    {
        $this->onlyPost();
        $request = Yii::$app->request;
        $kind = $request->post('jenis');
        if (!is_string($kind) || !isset(CapaianMengajiService::categories()[$kind])) {
            throw new BadRequestHttpException('Jenis capaian mengaji tidak valid.');
        }
        $id = $this->id($request->post('item'));
        $change = $request->post('perubahan');
        if (!is_string($change) || !preg_match('/^([1-9][0-9]{0,4}):([01])$/D', $change, $match)) {
            throw new BadRequestHttpException('Pilih ayat atau halaman yang akan ditandai.');
        }
        $filter = $this->filter($request->post('filter'));
        $progress = CapaianMengajiService::mark(
            Yii::$app->user->id, $kind, $id, (int) $match[1], $match[2] === '1', $filter, $this->page($request->post('halaman'))
        );
        $viewParams = ['jenis' => $kind, 'item' => $id, 'filter' => $filter];
        if (!$request->isAjax) {
            return $this->redirect(['kurikulum/index'] + $viewParams + ['halaman' => $progress['page']]);
        }
        return $this->asJson([
            'done' => $progress['done'],
            'total' => $progress['total'],
            'percentage' => $progress['percentage'],
            'html' => $this->renderPartial('_tombol', [
                'progress' => $progress, 'viewParams' => $viewParams, 'isQuran' => $kind === CapaianMengajiService::ALQURAN,
            ]),
        ]);
    }

    public function actionBuku()
    {
        $this->onlyPost();
        $request = Yii::$app->request;
        $kind = $request->post('jenis');
        if (!is_string($kind) || !isset(CapaianMengajiBuku::JENIS[$kind])) {
            throw new BadRequestHttpException('Jenis buku tidak valid.');
        }
        $id = $request->post('id', '');
        $id = $id === '' ? null : $this->id($id);
        $fields = [];
        foreach (['judul', 'edisi', 'jumlah_halaman'] as $field) {
            $value = $request->post($field, '');
            if (!is_string($value)) {
                throw new BadRequestHttpException('Format isian buku tidak valid.');
            }
            $fields[$field] = trim($value);
        }
        try {
            $book = CapaianMengajiService::saveBuku($kind, $id, $fields);
            return $this->ok('Buku mengaji disimpan.', ['kurikulum/index', 'jenis' => $kind, 'item' => $book->id]);
        } catch (IntegrityException) {
            Yii::$app->session->setFlash('danger', 'Judul dan edisi ini sudah terdaftar pada jenis buku tersebut.');
        } catch (HttpException $error) {
            throw $error;
        } catch (UserException $error) {
            Yii::$app->session->setFlash('danger', $error->getMessage());
        }
        return $this->redirect(['kurikulum/index', 'jenis' => $kind, 'item' => $id]);
    }

    private function id($value): string
    {
        if (!TerritoryDirectory::isId($value)) {
            throw new NotFoundHttpException('Materi mengaji tidak ditemukan.');
        }
        return (string) $value;
    }

    private function filter($value): string
    {
        return is_string($value) && isset(CapaianMengajiService::FILTERS[$value]) ? $value : 'semua';
    }

    private function page($value): int
    {
        return filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1;
    }
}
