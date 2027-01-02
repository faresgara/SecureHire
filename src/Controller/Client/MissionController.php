<?php

namespace App\Controller\Client;

use App\Controller\ChecksCsrfToken;
use App\Entity\Engagement;
use App\Entity\Scope;
use App\Entity\User;
use App\Enum\EngagementStatus;
use App\Form\BookingType;
use App\Form\Model\BookingRequest;
use App\Repository\EngagementRepository;
use App\Repository\FindingRepository;
use App\Security\Voter\EngagementVoter;
use App\Service\BookingService;
use App\Service\MissionWorkflow;
use Knp\Component\Pager\PaginatorInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/missions')]
#[IsGranted(User::ROLE_CLIENT)]
final class MissionController extends AbstractController
{
    use ChecksCsrfToken;

    #[Route('', name: 'app_mission_index', methods: ['GET'])]
    public function index(Request $request, EngagementRepository $missions, PaginatorInterface $paginator, #[CurrentUser] User $user): Response
    {
        $status = EngagementStatus::tryFrom($request->query->getString('status'));

        return $this->render('client/mission/index.html.twig', [
            'missions' => $paginator->paginate(
                $missions->createClientListQuery($user, $status),
                max(1, $request->query->getInt('page', 1)),
            ),
            'status' => $status,
        ]);
    }

    #[Route('/{id}', name: 'app_mission_show', requirements: ['id' => Requirement::POSITIVE_INT], methods: ['GET'])]
    #[IsGranted(EngagementVoter::VIEW, 'mission')]
    public function show(Engagement $mission, FindingRepository $findings): Response
    {
        return $this->render('client/mission/show.html.twig', [
            'mission' => $mission,
            'findings' => $findings->findPublished($mission),
        ]);
    }

    /** The authorisation is asked again: it must cover the new targets. */
    #[Route('/{id}/edit', name: 'app_mission_edit', requirements: ['id' => Requirement::POSITIVE_INT], methods: ['GET', 'POST'])]
    #[IsGranted(EngagementVoter::EDIT, 'mission')]
    public function edit(Engagement $mission, Request $request, BookingService $booking): Response
    {
        $tooLate = EngagementStatus::Pending !== $mission->getStatus();
        $details = new BookingRequest();
        $details->startDate = $mission->getStartDate();
        // Copies: the mission itself only changes once everything is valid.
        $details->scopes = array_values($mission->getScopes()->map(static fn (Scope $scope): Scope => (new Scope())
            ->setType($scope->getType())
            ->setValue($scope->getValue())
            ->setNotes($scope->getNotes()))->toArray());

        $form = $this->createForm(BookingType::class, $details, ['current_start_date' => $mission->getStartDate()])->handleRequest($request);
        if (!$tooLate && $form->isSubmitted() && $form->isValid()) {
            $tooLate = !$booking->update($mission, $details);
            if (!$tooLate) {
                $this->addFlash('success', 'The mission was updated.');
            }
        } elseif (!$tooLate) {
            return $this->render('client/mission/edit.html.twig', ['form' => $form, 'mission' => $mission]);
        }
        if ($tooLate) {
            $this->addFlash('danger', 'This mission can no longer be edited.');
        }

        return $this->redirectToRoute('app_mission_show', ['id' => $mission->getId()]);
    }

    #[Route('/{id}/cancel', name: 'app_mission_cancel', requirements: ['id' => Requirement::POSITIVE_INT], methods: ['POST'])]
    #[IsGranted(EngagementVoter::CANCEL, 'mission')]
    public function cancel(Engagement $mission, Request $request, MissionWorkflow $workflow): Response
    {
        $this->denyUnlessCsrfTokenIsValid('mission_cancel', $request);

        $workflow->apply($mission, MissionWorkflow::CANCEL)
            ? $this->addFlash('success', 'The mission was cancelled.')
            : $this->addFlash('danger', 'The work has started or the mission is over, so it can no longer be cancelled.');

        return $this->redirectToRoute('app_mission_show', ['id' => $mission->getId()]);
    }
}
