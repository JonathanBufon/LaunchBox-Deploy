<?php

namespace App\Form;

use App\Entity\Project;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\UrlType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ProjectType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class)
            ->add('provider', ChoiceType::class, [
                'choices' => [
                    'Selecione um provedor' => null,
                    'GitHub' => 'github',
                    'GitLab' => 'gitlab',
                ],
            ])
            ->add('repositoryUrl', UrlType::class)
            ->add('defaultBranch', TextType::class)
            ->add('apiToken', PasswordType::class, [
                'required' => false,
                'mapped' => false,
            ])
            ->add('description', TextareaType::class, [
                'required' => false,
            ])
            ->add('deployDirectory', TextType::class)
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Project::class,
        ]);
    }
}

