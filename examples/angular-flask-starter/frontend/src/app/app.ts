import { Component, signal } from '@angular/core';
import { RouterOutlet } from '@angular/router';
import { HttpClient } from '@angular/common/http';

@Component({
  imports: [RouterOutlet],
  selector: 'app-root',
  styleUrl: './app.css',
  templateUrl: './app.html',
})
export class App {
  protected readonly title = signal('frontend');
  protected flaskMessage = signal('');

  constructor(private http: HttpClient) {}

  getFlaskMessage() {
    this.http.get<any>('http://localhost:5000/api/hello')
      .subscribe({
        next: (response) => {
          this.flaskMessage.set(response.message);
        },
        error: (error) => {
          console.error('Backend connection failed:', error);
          this.flaskMessage.set('Unable to connect to Flask backend!');
        }
      });
  }
}
