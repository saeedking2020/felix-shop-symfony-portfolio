<?php

namespace App\Controller;

use App\Entity\Category;
use App\Form\CategoryType;
use App\Repository\CategoryRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class CategoryController extends AbstractController
{
    #[Route('admin/category', name: 'app_category')]
    public function index(CategoryRepository $categoryRepository): Response
    {
        $categories = $categoryRepository->findAll();

        return $this->render('admin/category/index.html.twig', [
            'categories' => $categories,
        ]);
    }

    #[Route("/admin/add/category", name: 'app_category_add')]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $category = new Category();
        $form = $this->createForm(CategoryType::class, $category);

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($category);
            $entityManager->flush();

            $this->addFlash('success', 'Category created!');

            return $this->redirectToRoute('app_category');
        }


        return $this->render('admin/category/new.html.twig', [
            'form' => $form,
            'isEdit' => false,
        ]);
    }

    #[Route("/admin/category/{id}", name: 'app_category_show')]
    public function show(Category $category): Response
    {

        return $this->render('admin/category/show.html.twig',
            ['category' => $category]);
    }

    #[Route("/admin/category/{id}/edit", name: 'app_category_edit')]
    public function edit(Category $category, Request $request, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(CategoryType::class, $category);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();
            $this->addFlash('success', 'Category updated!');

            return $this->redirectToRoute('app_category');
        }

        return $this->render('admin/category/new.html.twig',
            ['category' => $category, 'isEdit' => true, 'form' => $form]);

    }

    #[Route("/admin/category/{id}/delete", name: 'app_category_delete', methods: ['POST'])]
    public function delete(Category $category, Request $request, EntityManagerInterface $entityManager): Response
    {
        $entityManager->remove($category);
        $entityManager->flush();
        $this->addFlash('success', 'Category deleted!');

        return $this->redirectToRoute('app_category');
    }
}
