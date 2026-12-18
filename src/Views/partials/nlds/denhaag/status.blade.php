@php
	/**
	 * Exit when accessed directly.
	 *
	 * @package OWC_Mijn_Services
	 */
	if (!defined('ABSPATH')) {
	    exit();
	}

	use AchttienVijftien\Erling\Component;

	$steps = array_values($steps ?? []);

	// The marker and the title at the top of a step.
	$header = function (array $step, string $status): void {
		Component::render('@gemeente-denhaag/step-marker/StepMarker', [
			...Component::when(
				$status === 'checked',
				['appearance' => 'checked', 'children' => 'CheckedIcon'],
				['appearance' => Component::enum(['not-checked', 'current'], $status)],
			),
		]);
		Component::render('@gemeente-denhaag/process-steps/StepHeading', [
			'appearance' => Component::enum(['not-checked', 'checked', 'current'], $status),
			'children' => fn() => $step['title'] ?? '',
		]);
	};

	// The line to the next step, then the details of a step.
	$body = function (array $step, string $status, ?string $next): void {
		if ($next !== null) {
			Component::render('@gemeente-denhaag/step-marker/StepMarkerConnector', [
				'from' => 'main',
				'to' => 'main',
				// The line to the next step takes the state of its own step, unless the next step is still to come.
				'appearance' => Component::enum(['not-checked', 'checked', 'current'], $next === 'not-checked' ? $next : $status),
			]);
		}

		if (!empty($step['meta'])) {
			Component::render('@gemeente-denhaag/process-steps/StepMeta', ['children' => fn() => $step['meta']]);
		}

		if (!empty($step['date'])) {
			Component::render('@gemeente-denhaag/process-steps/StepMeta', ['date' => true, 'children' => fn() => $step['date']]);
		}
	};

	// The number of steps is only known at runtime, so each one is put together from the parts of a step.
	Component::render('@gemeente-denhaag/process-steps/StepList', [
		'children' => Component::slot(function () use ($steps, $header, $body) {
			foreach ($steps as $index => $step) {
				$status = $step['status'] ?? 'not-checked';
				$next = $steps[$index + 1]['status'] ?? null;

				Component::render('@gemeente-denhaag/process-steps/Step', [
					...Component::when(
						$status === 'current',
						['appearance' => 'current', 'current' => true],
						['appearance' => Component::enum(['not-checked', 'checked'], $status)],
					),
					'children' => [
						['@gemeente-denhaag/process-steps/StepHeader', [], Component::slot(fn() => $header($step, $status))],
						['@gemeente-denhaag/process-steps/StepBody', [], Component::slot(fn() => $body($step, $status, $next))],
					],
				]);
			}
		}),
	]);
@endphp
