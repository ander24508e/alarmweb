<?php

namespace App\Enums;

enum ContentType: string
{
    case Services = 'services';
    case News = 'news';
    case Campaigns = 'campaigns';
    case Trainings = 'trainings';
    case Pages = 'pages';
    case Gallery = 'gallery';
    case Faqs = 'faqs';
    case Documents = 'documents';
    case Banners = 'banners';

    public function label(): string
    {
        return match ($this) {
            self::Services => 'Alarmas comunitarias',
            self::News => 'Noticias',
            self::Campaigns => 'Campañas',
            self::Trainings => 'Capacitaciones',
            self::Pages => 'Páginas institucionales',
            self::Gallery => 'Galería',
            self::Faqs => 'Preguntas frecuentes',
            self::Documents => 'Documentos de transparencia',
            self::Banners => 'Banners',
        };
    }

    public function singularLabel(): string
    {
        return match ($this) {
            self::Services => 'Alarma comunitaria',
            self::News => 'Noticia',
            self::Campaigns => 'Campaña',
            self::Trainings => 'Capacitación',
            self::Pages => 'Página',
            self::Gallery => 'Elemento de galería',
            self::Faqs => 'Pregunta frecuente',
            self::Documents => 'Documento',
            self::Banners => 'Banner',
        };
    }

    public function statuses(): array
    {
        return match ($this) {
            self::Trainings => [
                'draft' => 'Borrador',
                'published' => 'Programada',
                'cancelled' => 'Cancelada',
                'completed' => 'Finalizada',
                'rescheduled' => 'Reprogramada',
            ],
            self::Services, self::Pages, self::Faqs => [
                'draft' => 'Borrador',
                'published' => 'Publicada',
                'archived' => 'Archivada',
            ],
            default => [
                'draft' => 'Borrador',
                'published' => 'Publicada',
                'archived' => 'Archivada',
            ],
        };
    }

    public function publicPath(): string
    {
        return match ($this) {
            self::Services => '/alarmas-comunitarias',
            self::News => '/noticias',
            self::Campaigns => '/campanas',
            self::Trainings => '/capacitaciones',
            self::Pages => '/',
            self::Gallery => '/galeria',
            self::Faqs => '/preguntas-frecuentes',
            self::Documents => '/transparencia',
            self::Banners => '/',
        };
    }
}
