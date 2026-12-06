<?php

namespace App\Controller;

use App\Entity\User;
use App\Entity\WatchlistItem;
use App\Form\WatchlistItemType;
use App\Repository\MovieRepository;
use App\Repository\WatchlistItemRepository;
use App\Service\WatchlistLogic;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/watchlist')]
#[IsGranted('ROLE_USER')]
final class WatchlistController extends AbstractController
{
    #[Route(name: 'app_watchlist_index', methods: ['GET'])]
    public function index(Request $request, WatchlistItemRepository $repository, WatchlistLogic $logic): Response
    {
        $user = $this->currentUser();

        $status = $request->query->getString('status');
        if (!\in_array($status, [WatchlistItem::STATUS_TO_WATCH, WatchlistItem::STATUS_WATCHING, WatchlistItem::STATUS_WATCHED], true)) {
            $status = '';
        }

        return $this->render('watchlist/index.html.twig', [
            'items' => $repository->findByOwner($user, $status ?: null),
            'completion_rate' => $logic->completionRate($repository->findStatusesByOwner($user)),
            'status' => $status,
        ]);
    }

    #[Route('/new', name: 'app_watchlist_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        EntityManagerInterface $entityManager,
        MovieRepository $movieRepository,
        WatchlistLogic $logic,
    ): Response {
        $item = new WatchlistItem();
        $item->setOwner($this->currentUser());

        $movieId = $request->query->getInt('movie');
        if ($movieId > 0 && !$request->isMethod('POST')) {
            $item->setMovie($movieRepository->find($movieId));
        }

        $form = $this->createForm(WatchlistItemType::class, $item);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $item->setStatus($logic->resolveStatus($item->getProgress()));
            $entityManager->persist($item);
            $entityManager->flush();

            $this->addFlash('success', 'Film ajouté à votre watchlist.');

            return $this->redirectToRoute('app_watchlist_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('watchlist/new.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_watchlist_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(
        Request $request,
        WatchlistItem $item,
        EntityManagerInterface $entityManager,
        WatchlistLogic $logic,
    ): Response {
        $this->denyUnlessOwner($item);

        $form = $this->createForm(WatchlistItemType::class, $item, ['lock_movie' => true]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $item->setStatus($logic->resolveStatus($item->getProgress()));
            $entityManager->flush();

            $this->addFlash('success', 'Watchlist mise à jour.');

            return $this->redirectToRoute('app_watchlist_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('watchlist/edit.html.twig', [
            'item' => $item,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/delete', name: 'app_watchlist_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Request $request, WatchlistItem $item, EntityManagerInterface $entityManager): Response
    {
        $this->denyUnlessOwner($item);

        if ($this->isCsrfTokenValid('delete' . $item->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($item);
            $entityManager->flush();

            $this->addFlash('success', 'Film retiré de votre watchlist.');
        }

        return $this->redirectToRoute('app_watchlist_index', [], Response::HTTP_SEE_OTHER);
    }

    private function currentUser(): User
    {
        $user = $this->getUser();
        \assert($user instanceof User);

        return $user;
    }

    /**
     * Protection anti-IDOR : un utilisateur ne touche qu'à SES éléments,
     * même s'il change l'identifiant dans l'URL (HTTP 403).
     */
    private function denyUnlessOwner(WatchlistItem $item): void
    {
        if ($item->getOwner()?->getId() !== $this->currentUser()->getId()) {
            throw $this->createAccessDeniedException('Cet élément ne vous appartient pas.');
        }
    }
}
