<?php

namespace App\Controller;

use App\Entity\Product;
use App\Form\ProductType;
use App\Repository\ProductRepository;
use App\Service\UploaderHelper;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use function Symfony\Bundle\FrameworkBundle\Controller\redirect;

final class ProductController extends AbstractController
{
    #[Route('/admin/view/products', name: 'app_product')]
    public function index(ProductRepository $productRepository): Response
    {
        $products = $productRepository->findAll();
        return $this->render('admin/product/index.html.twig', [
            'products' => $products,
        ]);
    }

    #[Route('/admin/add/products', name: 'app_product_add')]
    public function new(Request $request, EntityManagerInterface $entityManager, UploaderHelper $uploaderHelper)
    {
        $product = new Product();
        $form = $this->createForm(ProductType::class, $product);

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $product->setCreatedAt(new \DateTimeImmutable());

            $uploadedFile = $form->get('image')->getData();
            if ($uploadedFile !== null) {
                $newFilename = $uploaderHelper->uploadProductImage($uploadedFile);
                $product->setImage($newFilename);
            }

            $entityManager->persist($product);
            $entityManager->flush();

            $this->addFlash('success', 'Product added successfully.');

            return $this->redirectToRoute('app_product');
        }

        return $this->render('admin/product/new.html.twig', [
            'form' => $form,
            'isEdit' => false,
        ]);
    }

    #[Route("/admin/product/show/{id}", name: 'app_product_show')]
    public function show(Product $product): Response
    {
        return $this->render('admin/product/show.html.twig', ['product' => $product]);
    }

    #[Route("/admin/edit/product/{id}", name: 'app_product_edit')]
    public function edit(Request $request, Product $product, EntityManagerInterface $entityManager, UploaderHelper $uploaderHelper): Response
    {
        $thumbnail = $product->getImage();
        $form = $this->createForm(ProductType::class, $product);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $product->setUpdatedAt(new \DateTimeImmutable());
            $uploadedFile = $form->get('image')->getData();
            if ($uploadedFile !== null) {
                if ($thumbnail !== null) {//remove existing file image
                    $uploaderHelper->deleteProductImage($thumbnail);
                }
                $newFilename = $uploaderHelper->uploadProductImage($uploadedFile);
                $product->setImage($newFilename);
            }
            $entityManager->flush();
            $this->addFlash('success', 'Product edited successfully.');
            return $this->redirectToRoute('app_product');
        }
        return $this->render('admin/product/new.html.twig', ['form' => $form, 'isEdit' => true]);
    }

    #[Route("/admin/delete/product/{id}", name: 'app_product_delete', methods: ['POST'])]
    public function delete(Product $product, EntityManagerInterface $entityManager, UploaderHelper $uploaderHelper): Response
    {
        if($product->getImage() !== null){
            $uploaderHelper->deleteProductImage($product->getImage());
        }
        $entityManager->remove($product);
        $entityManager->flush();

        $this->addFlash('success', 'Product deleted successfully.');

        return $this->redirectToRoute('app_product');
    }
}
