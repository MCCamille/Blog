<?php

namespace App\Controller;

use App\Entity\Article;
use App\Repository\ArticleRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\Request;
use App\Form\ArticleType;
use Doctrine\ORM\EntityManagerInterface;
use App\Entity\Commentaire;
use App\Form\CommentaireType;
use App\Repository\CommentaireRepository;

class ArticleController extends AbstractController
{
    #[Route('/article/list', name: 'article_list', methods: ['GET'])]
    public function list(ArticleRepository $repository): Response
    {
        return $this->render('article/list.html.twig', [
            'articles' => $repository->findBy(['publie' => true], ['date' => 'DESC']),
        ]);
    }

    #[Route('/article/show/{id}', name: 'article_show', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function show(
        Article $article,
        Request $request,
        EntityManagerInterface $entityManager,
        CommentaireRepository $commentaireRepository,
    ): Response {
        if (!$article->isPublie()) {
            throw $this->createNotFoundException('Article introuvable.');
        }

        $commentaire = new Commentaire();
        $form = $this->createForm(CommentaireType::class, $commentaire);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $commentaire->setArticle($article);
            $commentaire->setDate(new \DateTimeImmutable());
            $commentaire->setPublie(true);

            $entityManager->persist($commentaire);
            $entityManager->flush();

            $this->addFlash('success', 'Votre commentaire a bien été ajouté.');

            return $this->redirectToRoute('article_show', ['id' => $article->getId()]);
        }

        return $this->render('article/show.html.twig', [
            'article' => $article,
            'commentaires' => $commentaireRepository->findPublishedByArticle($article),
            'form' => $form,
        ]);
    }

    #[Route('/article/new', name: 'article_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $article = new Article();
        $article->setDate(new \DateTimeImmutable());

        $form = $this->createForm(ArticleType::class, $article);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($article);
            $entityManager->flush();

            $this->addFlash('success', 'Article créé avec succès.');

            if ($article->isPublie()) {
                return $this->redirectToRoute('article_show', ['id' => $article->getId()]);
            }

            return $this->redirectToRoute('article_list');
        }

        return $this->render('article/new.html.twig', ['form' => $form]);
    }

    #[Route('/article/edit/{id}', name: 'article_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(Article $article, Request $request, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(ArticleType::class, $article);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            $this->addFlash('success', 'Article mis à jour.');

            if ($article->isPublie()) {
            return $this->redirectToRoute('article_show', ['id' => $article->getId()]);
        }

        return $this->redirectToRoute('article_list');
        }

        return $this->render('article/edit.html.twig', [
            'form' => $form,
            'article' => $article,
        ]);
    }

    #[Route('/article/delete/{id}', name: 'article_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function delete(Article $article, Request $request, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete' . $article->getId(), $request->request->get('_token'))) {
            $entityManager->remove($article);
            $entityManager->flush();

            $this->addFlash('success', 'Article supprimé.');
        }

        return $this->redirectToRoute('article_list');
    }
}
