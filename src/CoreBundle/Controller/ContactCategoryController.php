<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace LiveLMS\CoreBundle\Controller;

use Doctrine\ORM\EntityManagerInterface;
use LiveLMS\CoreBundle\Entity\ContactCategory;
use LiveLMS\CoreBundle\Form\ContactCategoryType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
#[Route('/contact/category')]
class ContactCategoryController extends AbstractController
{
    #[Route('/', name: 'livelms_contact_category_index', methods: ['GET'])]
    public function index(EntityManagerInterface $entityManager): Response
    {
        $contactCategories = $entityManager
            ->getRepository(ContactCategory::class)
            ->findAll()
        ;

        return $this->render('@LiveLMSCore/ContactCategory/index.html.twig', [
            'contact_categories' => $contactCategories,
        ]);
    }

    #[Route('/new', name: 'livelms_contact_category_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $contactCategory = new ContactCategory();
        $form = $this->createForm(ContactCategoryType::class, $contactCategory);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($contactCategory);
            $entityManager->flush();

            return $this->redirectToRoute('livelms_contact_category_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('@LiveLMSCore/ContactCategory/new.html.twig', [
            'contact_category' => $contactCategory,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'livelms_contact_category_show', methods: ['GET'])]
    public function show(ContactCategory $contactCategory): Response
    {
        return $this->render('@LiveLMSCore/ContactCategory/show.html.twig', [
            'contact_category' => $contactCategory,
        ]);
    }

    #[Route('/{id}/edit', name: 'livelms_contact_category_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, ContactCategory $contactCategory, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(ContactCategoryType::class, $contactCategory);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            return $this->redirectToRoute('livelms_contact_category_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('@LiveLMSCore/ContactCategory/edit.html.twig', [
            'contact_category' => $contactCategory,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'livelms_contact_category_delete', methods: ['POST'])]
    public function delete(Request $request, ContactCategory $contactCategory, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$contactCategory->getId(), $request->request->get('_token'))) {
            $entityManager->remove($contactCategory);
            $entityManager->flush();
        }

        return $this->redirectToRoute('livelms_contact_category_index', [], Response::HTTP_SEE_OTHER);
    }
}
