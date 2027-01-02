<?php

namespace App\Controller\Admin;

use App\Controller\ChecksCsrfToken;
use App\Entity\Category;
use App\Entity\User;
use App\Form\CategoryType;
use App\Repository\CategoryRepository;
use App\Repository\ServicePackageRepository;
use Doctrine\DBAL\Exception\ForeignKeyConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Knp\Component\Pager\PaginatorInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/categories')]
#[IsGranted(User::ROLE_ADMIN)]
final class CategoryController extends AbstractController
{
    use ChecksCsrfToken;

    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
    }

    #[Route('', name: 'admin_category_index', methods: ['GET'])]
    public function index(Request $request, CategoryRepository $categories, PaginatorInterface $paginator): Response
    {
        return $this->render('admin/category/index.html.twig', [
            'categories' => $paginator->paginate($categories->createListQuery(), max(1, $request->query->getInt('page', 1))),
        ]);
    }

    #[Route('/new', name: 'admin_category_new', methods: ['GET', 'POST'])]
    public function new(Request $request): Response
    {
        return $this->handleForm(new Category(), $request, 'The category was created.');
    }

    #[Route('/{id}/edit', name: 'admin_category_edit', requirements: ['id' => Requirement::POSITIVE_INT], methods: ['GET', 'POST'])]
    public function edit(Category $category, Request $request): Response
    {
        return $this->handleForm($category, $request, 'The category was updated.');
    }

    #[Route('/{id}/delete', name: 'admin_category_delete', requirements: ['id' => Requirement::POSITIVE_INT], methods: ['POST'])]
    public function delete(Category $category, Request $request, ServicePackageRepository $offers): Response
    {
        $this->denyUnlessCsrfTokenIsValid('category_delete', $request);

        try {
            $deletable = 0 === $offers->count(['category' => $category]);
            if ($deletable) {
                $this->entityManager->remove($category);
                $this->entityManager->flush();
            }
        } catch (ForeignKeyConstraintViolationException) {
            $deletable = false; // An offer was added between the check and the deletion.
        }

        $deletable
            ? $this->addFlash('success', 'The category was deleted.')
            : $this->addFlash('danger', 'This category still contains offers. Move or delete them first.');

        return $this->redirectToRoute('admin_category_index');
    }

    private function handleForm(Category $category, Request $request, string $message): Response
    {
        $form = $this->createForm(CategoryType::class, $category)->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->entityManager->persist($category);
            $this->entityManager->flush();
            $this->addFlash('success', $message);

            return $this->redirectToRoute('admin_category_index');
        }

        return $this->render('admin/category/form.html.twig', ['form' => $form, 'category' => $category]);
    }
}
