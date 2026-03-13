<?php
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\ModuleManager;
use Bitrix\Main\Application;
use Bitrix\Main\IO\Directory;

Loc::loadMessages(__FILE__);

class clinic_schedule extends CModule
{
    public $MODULE_ID = 'clinic.schedule';
    public $MODULE_VERSION;
    public $MODULE_VERSION_DATE;
    public $MODULE_NAME;
    public $MODULE_DESCRIPTION;

    public function __construct()
    {
        $arModuleVersion = [];
        include __DIR__ . '/version.php';

        if (is_array($arModuleVersion) && isset($arModuleVersion['VERSION'])) {
            $this->MODULE_VERSION = $arModuleVersion['VERSION'];
            $this->MODULE_VERSION_DATE = $arModuleVersion['VERSION_DATE'];
        }

        $this->MODULE_NAME = 'Управление расписанием врачей';
        $this->MODULE_DESCRIPTION = 'Модуль для управления рабочими днями и временем врачей';
    }

    public function DoInstall()
    {
        global $APPLICATION;

        if ($this->isVersionD7()) {
            $this->InstallDB();
            $this->InstallFiles();
            ModuleManager::registerModule($this->MODULE_ID);
        } else {
            $APPLICATION->ThrowException('Не поддерживается версия главного модуля. Необходима D7.');
        }
    }

    public function DoUninstall()
    {
        $this->UnInstallDB();
        $this->UnInstallFiles();
        ModuleManager::unRegisterModule($this->MODULE_ID);
    }

    public function InstallDB()
    {
        $connection = Application::getConnection();
        $sql = file_get_contents(__DIR__ . '/db/mysql/install.sql');
        $errors = $connection->executeSqlBatch($sql);
        return empty($errors);
    }

    public function UnInstallDB()
    {
        $connection = Application::getConnection();
        $sql = file_get_contents(__DIR__ . '/db/mysql/uninstall.sql');
        $errors = $connection->executeSqlBatch($sql);
        return empty($errors);
    }

    public function InstallFiles()
    {
        $documentRoot = Application::getDocumentRoot();
        CopyDirFiles(
            __DIR__ . '/admin',
            $documentRoot . '/bitrix/admin',
            true,
            true
        );
        return true;
    }

    public function UnInstallFiles()
    {
        $documentRoot = Application::getDocumentRoot();
        DeleteDirFiles(
            __DIR__ . '/admin',
            $documentRoot . '/bitrix/admin'
        );
        return true;
    }

    public function isVersionD7()
    {
        return CheckVersion(ModuleManager::getVersion('main'), '14.00.00');
    }
}