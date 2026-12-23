<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Forms\Listener;

use OCA\Circles\Events\ChangingCircleOwnerEvent;
use OCA\Circles\Events\CircleDestroyedEvent;
use OCA\Forms\Db\FormMapper;
use OCA\Forms\Service\CirclesService;
use OCA\Forms\Service\FormsService;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventListener;

/** @implements IEventListener<ChangingCircleOwnerEvent|CircleDestroyedEvent> */
class TeamOwnershipListener implements IEventListener {
	public function __construct(
		private readonly FormMapper $formMapper,
		private readonly FormsService $formsService,
		private readonly CirclesService $circlesService,
	) {
	}

	#[\Override]
	public function handle(Event $event): void {
		if ($event instanceof CircleDestroyedEvent) {
			foreach ($this->formMapper->findByTeamId($event->getCircle()->getSingleId()) as $form) {
				$this->formsService->deleteForm($form);
			}
			return;
		}
		if (!$event instanceof ChangingCircleOwnerEvent) {
			return;
		}

		$teamId = $event->getCircle()->getSingleId();
		$ownerId = $this->circlesService->cacheTeamOwner($teamId, $event->getNewOwner());
		if ($ownerId === null) {
			return;
		}
		foreach ($this->formMapper->findByTeamId($teamId) as $form) {
			if ($ownerId !== $form->getOwnerId()) {
				$form->assignOwner($ownerId, $teamId);
				$this->formMapper->update($form);
			}
		}
	}
}
