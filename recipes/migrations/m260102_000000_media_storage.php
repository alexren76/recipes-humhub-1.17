<?php

use humhub\components\Migration;

class m260102_000000_media_storage extends Migration
{
    public function up()
    {
        $schema = $this->db->getTableSchema('recipes_media', true);
        if ($schema && !isset($schema->columns['file_name'])) {
            $this->addColumn('recipes_media', 'file_name', $this->string(255));
            $this->addColumn('recipes_media', 'mime_type', $this->string(100));
        }
    }

    public function down()
    {
        echo "m260102_000000_media_storage non supporta il down.\n";
        return false;
    }
}
