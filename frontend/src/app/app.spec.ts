import { TestBed } from '@angular/core/testing';
import { provideHttpClient } from '@angular/common/http';
import { HttpTestingController, provideHttpClientTesting } from '@angular/common/http/testing';
import { App } from './app';

describe('App', () => {
  beforeEach(async () => {
    localStorage.clear();
    await TestBed.configureTestingModule({
      imports: [App],
      providers: [provideHttpClient(), provideHttpClientTesting()],
    }).compileComponents();
  });

  it('renders the dashboard title and tabs', () => {
    const fixture = TestBed.createComponent(App);
    fixture.detectChanges();
    const el: HTMLElement = fixture.nativeElement;
    expect(el.querySelector('h1')?.textContent).toContain('Fraud Detection');
    expect(el.textContent).toContain('My records');
    expect(el.textContent).toContain('Model catalog');
    TestBed.inject(HttpTestingController).match(() => true);
  });

  it('formats percentages and decisions', () => {
    const app = TestBed.createComponent(App).componentInstance;
    expect(app.percent(0.1234)).toBe('12.34%');
    expect(app.percent(null)).toBe('–');
    expect(app.decisionText('FLAG_FRAUD')).toBe('Flag as fraud');
  });

  it('is not in static mode on localhost / EC2', () => {
    const app = TestBed.createComponent(App).componentInstance;
    expect(app.deployedStatic).toBe(false);
  });
});
