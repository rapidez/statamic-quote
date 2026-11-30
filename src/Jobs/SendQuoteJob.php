<?php

namespace Rapidez\StatamicQuote\Jobs;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Mail\PendingMail;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Mail;
use Rapidez\Core\Facades\Rapidez;
use Rapidez\StatamicQuote\Mail\Quote;
use Statamic\Facades\Site;
use TorMorten\Eventy\Facades\Eventy;

class SendQuoteJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public function __construct(protected array $quoteData) { }

    public function handle() {
        $email = $this->quoteData['formData']['email'] ?? null;
        if (! $email) {
            return;
        }

        Rapidez::setStore($this->quoteData['store']);

        $site = Site::all()
            ->filter(fn($_site) => ($_site?->attributes()['magento_store_id'] ?? null) == config('rapidez.store'))
            ->first();

        Site::setCurrent($site->handle());


        $pdf = Pdf::loadView('rapidez-quote::exports.quote', $this->quoteData)
            ->setOption('fontDir', resource_path('/css/fonts'));

        /** @var PendingMail $mail */
        $mail = Eventy::filter('quote.mail', Mail::to($email), $this->quoteData);
        $mail->send(new Quote($pdf, $this->quoteData));
    }
}
