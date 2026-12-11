<?php

use humhub\components\Migration;

class m260101_000000_initial extends Migration
{
    public function up()
    {
        $this->safeCreateTable('recipes_recipe', [
            'id' => $this->primaryKey(),
            'title' => $this->string(200)->notNull(),
            'description' => $this->text(),
            'category' => $this->string(100),
            'difficulty' => $this->string(20)->defaultValue('media'),
            'prep_time' => $this->integer(),
            'cook_time' => $this->integer(),
            'base_servings' => $this->integer()->notNull()->defaultValue(4),
            'ingredients' => $this->text(),
            'steps' => $this->text(),
            'allergens' => $this->string(255),
            'cook_method' => $this->string(100),
            'cook_temp' => $this->integer(),
            'cook_notes' => $this->text(),
            'chef_tips' => $this->text(),
            'video_urls' => $this->text(),
        ]);

        $this->safeCreateTable('recipes_media', [
            'id' => $this->primaryKey(),
            'recipe_id' => $this->integer()->notNull(),
            'file_guid' => $this->string(45)->notNull(),
            'kind' => $this->string(10)->notNull()->defaultValue('image'),
            'caption' => $this->string(500),
            'sort_order' => $this->integer()->notNull()->defaultValue(0),
        ]);
        $this->createIndex('idx_recipes_media_recipe', 'recipes_media', 'recipe_id');
    }

    public function down()
    {
        echo "m260101_000000_initial non supporta il down.\n";
        return false;
    }
}
