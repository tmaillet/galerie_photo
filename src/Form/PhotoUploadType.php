<?php

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Image;
use Symfony\Component\Validator\Constraints\NotNull;

class PhotoUploadType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('file', FileType::class, [
            'label' => 'Photo (JPEG ou PNG, 5 Mo maximum)',
            'constraints' => [
                new NotNull(message: 'Choisissez un fichier.'),
                new Image(
                    maxSize: '5Mi',
                    mimeTypes: ['image/jpeg', 'image/png'],
                    maxSizeMessage: 'Le fichier est trop volumineux ({{ size }} {{ suffix }}). Taille maximale : 5 Mo.',
                    mimeTypesMessage: 'Le fichier doit être une image JPEG ou PNG.',
                    uploadIniSizeErrorMessage: 'Le fichier dépasse la taille maximale de 5 Mo.',
                    uploadFormSizeErrorMessage: 'Le fichier dépasse la taille maximale de 5 Mo.',
                ),
            ],
        ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['attr' => ['novalidate' => 'novalidate']]);
    }
}
